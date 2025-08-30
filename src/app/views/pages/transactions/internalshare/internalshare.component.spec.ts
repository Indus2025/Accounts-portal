import { ComponentFixture, TestBed } from '@angular/core/testing';

import { InternalshareComponent } from './internalshare.component';

describe('InternalshareComponent', () => {
  let component: InternalshareComponent;
  let fixture: ComponentFixture<InternalshareComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ InternalshareComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(InternalshareComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
