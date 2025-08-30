import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ExternalshareComponent } from './externalshare.component';

describe('ExternalshareComponent', () => {
  let component: ExternalshareComponent;
  let fixture: ComponentFixture<ExternalshareComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ExternalshareComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ExternalshareComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
