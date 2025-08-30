import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddinternalshareComponent } from './addinternalshare.component';

describe('AddinternalshareComponent', () => {
  let component: AddinternalshareComponent;
  let fixture: ComponentFixture<AddinternalshareComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddinternalshareComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddinternalshareComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
